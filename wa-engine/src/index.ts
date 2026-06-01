import express, { Request, Response } from 'express';
import cors from 'cors';
import path from 'path';
import fs from 'fs';
import pino from 'pino';
import makeWASocket, {
    useMultiFileAuthState,
    DisconnectReason,
    fetchLatestBaileysVersion,
    makeCacheableSignalKeyStore,
    WASocket,
    delay
} from '@whiskeysockets/baileys';
import { Boom } from '@hapi/boom';
import QRCode from 'qrcode';

const app = express();
const port = process.env.PORT || 3000;

app.use(cors());
app.use(express.json());

// Global state trackers
const activeSockets: { [sessionId: string]: WASocket } = {};
const qrCodes: { [sessionId: string]: string } = {};
const sessionStates: {
    [sessionId: string]: {
        status: 'connected' | 'disconnected' | 'connecting';
        phone?: string;
        profileName?: string;
        profilePicture?: string;
    }
} = {};

const logger = pino({ level: 'silent' });

// Ensure session root folder exists
const sessionsRootDir = path.join(__dirname, '../sessions');
if (!fs.existsSync(sessionsRootDir)) {
    fs.mkdirSync(sessionsRootDir, { recursive: true });
}

/**
 * Initialize a single Baileys WhatsApp Session.
 */
async function initSession(sessionId: string): Promise<WASocket> {
    if (activeSockets[sessionId]) {
        return activeSockets[sessionId];
    }

    console.log(`[WA-Engine] Initializing WhatsApp session: ${sessionId}`);
    const sessionDir = path.join(sessionsRootDir, sessionId);
    if (!fs.existsSync(sessionDir)) {
        fs.mkdirSync(sessionDir, { recursive: true });
    }

    const { state, saveCreds } = await useMultiFileAuthState(sessionDir);
    const { version } = await fetchLatestBaileysVersion();

    const sock = makeWASocket({
        version,
        auth: {
            creds: state.creds,
            keys: makeCacheableSignalKeyStore(state.keys, logger),
        },
        printQRInTerminal: false,
        logger,
    });

    activeSockets[sessionId] = sock;
    sessionStates[sessionId] = { status: 'connecting' };

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', async (update: any) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr) {
            try {
                // Generate a highly compact base64 data-URI QR code for the frontend
                const qrBase64 = await QRCode.toDataURL(qr);
                qrCodes[sessionId] = qrBase64;
                sessionStates[sessionId] = { status: 'connecting' };
                console.log(`[WA-Engine] QR Code generated for session: ${sessionId}`);
            } catch (err) {
                console.error('[WA-Engine] Failed to generate QR base64:', err);
            }
        }

        if (connection === 'close') {
            const statusCode = (lastDisconnect?.error as Boom)?.output?.statusCode;
            const shouldReconnect = statusCode !== DisconnectReason.loggedOut;
            console.log(`[WA-Engine] Connection closed for ${sessionId}. Reconnecting: ${shouldReconnect} (Code: ${statusCode})`);

            delete qrCodes[sessionId];

            if (shouldReconnect) {
                delete activeSockets[sessionId];
                // Wait 5 seconds before trying to reconnect
                setTimeout(() => initSession(sessionId), 5000);
            } else {
                sessionStates[sessionId] = { status: 'disconnected' };
                delete activeSockets[sessionId];
                // Remove folder credentials since they logged out
                try {
                    fs.rmSync(sessionDir, { recursive: true, force: true });
                } catch (e) {
                    console.error('[WA-Engine] Failed to delete session dir:', e);
                }
            }
        } else if (connection === 'open') {
            console.log(`[WA-Engine] Session ${sessionId} connected successfully!`);
            delete qrCodes[sessionId];

            const jid = sock.user?.id;
            const phone = jid ? jid.split(':')[0] : '';
            const profileName = sock.user?.name || 'WhatsApp User';

            let profilePicture = '';
            try {
                // Fetch profile avatar
                profilePicture = await sock.profilePictureUrl(jid!, 'image') || '';
            } catch (e) {
                // Fallback if picture is private or missing
            }

            sessionStates[sessionId] = {
                status: 'connected',
                phone,
                profileName,
                profilePicture,
            };
        }
    });

    // Handle Incoming Chats and forward them back to Laravel via Webhook
    sock.ev.on('messages.upsert', async (m: any) => {
        if (m.type !== 'notify') return;

        for (const message of m.messages) {
            // Ignore messages sent by ourselves or system messages
            if (message.key.fromMe || !message.message) continue;

            const text = message.message.conversation || 
                         message.message.extendedTextMessage?.text || 
                         '';

            const senderJid = message.key.remoteJid;
            if (!senderJid) continue;

            const senderPhone = senderJid.split('@')[0];
            const senderName = message.pushName || 'WhatsApp Contact';

            console.log(`[WA-Engine] Incoming message from ${senderPhone} to session ${sessionId}: "${text}"`);

            // POST event back to Laravel App Container on private docker network
            try {
                const laravelWebhookUrl = 'http://app:8000/api/whatsapp/webhook';
                const payload = {
                    sessionId,
                    senderPhone,
                    senderName,
                    text,
                    messageType: 'text',
                    timestamp: message.messageTimestamp
                };

                // Node Fetch or standard fetch in Node 18+
                await fetch(laravelWebhookUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
            } catch (e) {
                console.error('[WA-Engine] Webhook dispatcher exception:', e);
            }
        }
    });

    return sock;
}

/**
 * Auto-Resume all existing sessions in persistent folder on server start
 */
function autoResumeSessions() {
    try {
        const folders = fs.readdirSync(sessionsRootDir);
        for (const folder of folders) {
            const sessionPath = path.join(sessionsRootDir, folder);
            if (fs.statSync(sessionPath).isDirectory()) {
                console.log(`[WA-Engine] Resuming session folder: ${folder}`);
                initSession(folder).catch(err => {
                    console.error(`[WA-Engine] Failed to auto-resume session ${folder}:`, err);
                });
            }
        }
    } catch (e) {
        console.error('[WA-Engine] Failed to read sessions folder for auto-resume:', e);
    }
}

// REST Routes

/**
 * Create/Start a session
 */
app.post('/session/create', async (req: Request, res: Response) => {
    const { sessionId } = req.body;
    if (!sessionId) {
        return res.status(400).json({ error: 'sessionId is required' });
    }

    try {
        await initSession(sessionId);
        return res.json({ success: true, status: 'connecting' });
    } catch (err: any) {
        return res.status(500).json({ error: err.message });
    }
});

/**
 * Check connection status / fetch QR code
 */
app.get('/session/status/:sessionId', (req: Request, res: Response) => {
    const { sessionId } = req.params;
    const qr = qrCodes[sessionId];
    const state = sessionStates[sessionId];

    if (!state) {
        return res.json({ connected: false, state: 'disconnected' });
    }

    if (state.status === 'connecting' && qr) {
        return res.json({
            connected: false,
            state: 'connecting',
            qrCode: qr
        });
    }

    return res.json({
        connected: state.status === 'connected',
        state: state.status,
        phone: state.phone,
        profile_name: state.profileName,
        profile_picture: state.profilePicture
    });
});

/**
 * Disconnect a session
 */
app.post('/session/disconnect/:sessionId', async (req: Request, res: Response) => {
    const { sessionId } = req.params;
    const sock = activeSockets[sessionId];

    if (sock) {
        try {
            await sock.logout();
            delete activeSockets[sessionId];
            delete qrCodes[sessionId];
            sessionStates[sessionId] = { status: 'disconnected' };
            return res.json({ success: true });
        } catch (err: any) {
            return res.status(500).json({ error: err.message });
        }
    }

    return res.status(404).json({ error: 'Session not active' });
});

/**
 * Delete a session completely
 */
app.delete('/session/delete/:sessionId', async (req: Request, res: Response) => {
    const { sessionId } = req.params;
    const sock = activeSockets[sessionId];

    if (sock) {
        try {
            await sock.logout();
        } catch (e) {}
        delete activeSockets[sessionId];
    }

    delete qrCodes[sessionId];
    sessionStates[sessionId] = { status: 'disconnected' };

    const sessionDir = path.join(sessionsRootDir, sessionId);
    if (fs.existsSync(sessionDir)) {
        try {
            fs.rmSync(sessionDir, { recursive: true, force: true });
        } catch (e) {}
    }

    return res.json({ success: true });
});

/**
 * Outbound message api
 */
app.post('/session/send-text/:sessionId', async (req: Request, res: Response) => {
    const { sessionId } = req.params;
    const { to, text } = req.body;

    if (!to || !text) {
        return res.status(400).json({ error: 'Parameters "to" and "text" are required' });
    }

    const sock = activeSockets[sessionId];
    if (!sock) {
        return res.status(404).json({ error: 'Session not found or inactive' });
    }

    try {
        // Clean receiver number format
        let cleanedNum = to.replace(/\D/g, '');
        if (!cleanedNum.endsWith('@s.whatsapp.net')) {
            cleanedNum = `${cleanedNum}@s.whatsapp.net`;
        }

        const sentMsg = await sock.sendMessage(cleanedNum, { text: text });
        return res.json({ success: true, messageId: sentMsg?.key.id });
    } catch (err: any) {
        return res.status(500).json({ error: err.message });
    }
});

// Start Express
app.listen(port, () => {
    console.log(`[WA-Engine] NexaBot WhatsApp microservice listening on port ${port}`);
    // Auto-Resume previously authenticated logins
    autoResumeSessions();
});
