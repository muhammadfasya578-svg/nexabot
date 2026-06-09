# OCR Preview Endpoint

Quick helper to test image -> OCR locally before enabling full WhatsApp flow.

Endpoint:

- `GET /debug/ocr-preview?image_url={URL}`

Response:

- `200` JSON: `{ image_url, ocr_text }
- `422` validation errors
- `500` extraction error

Quick test (synchronous):

1. Prefer quick test without queue/workers:

```bash
# from project root
QUEUE_CONNECTION=sync php artisan serve --port=8000
# then in browser or curl:
curl "http://127.0.0.1:8000/debug/ocr-preview?image_url=https://example.com/image.jpg"
```

2. If you want to run the full WhatsApp flow:

- Ensure `QUEUE_CONNECTION` is a working queue (e.g., `database` with migrations run) and `php artisan queue:work` is running.
- Install `tesseract` on the host/container for faster local OCR: `sudo apt-get install -y tesseract-ocr`.
- Make sure the webhook from your WhatsApp engine posts media fields that your `ProcessAIAutoReplyJob` extracts.

Notes:

- The endpoint uses the same `ImageToTextService` implemented in the app so results reflect production behavior.
- Use this to debug OCR quality and confirm the image URL is accessible from the server/container.
