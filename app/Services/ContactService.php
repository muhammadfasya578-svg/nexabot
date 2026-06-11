<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\ContactNote;
use App\Models\ContactTag;
use App\Models\WhatsappDevice;

class ContactService
{
    /**
     * Create or update contact
     */
    public function createOrUpdate(
        WhatsappDevice $device,
        string $phoneNumber,
        string $name = null,
        string $profilePicture = null
    ): Contact {
        $contact = Contact::updateOrCreate(
            [
                'device_id' => $device->id,
                'phone_number' => $phoneNumber,
            ],
            [
                'user_id' => $device->user_id,
                'name' => $name,
                'profile_picture' => $profilePicture,
                'last_interaction' => now(),
                'status' => 'active',
            ]
        );

        // Automatically create a Conversation record so they appear in the inbox immediately
        \App\Models\Conversation::firstOrCreate(
            [
                'user_id' => $device->user_id,
                'contact_id' => $contact->id,
            ],
            [
                'device_id' => $device->id,
                'unread_count' => 0,
                'last_message_at' => now(),
            ]
        );

        return $contact;
    }

    /**
     * Get user contacts with pagination
     */
    public function getUserContacts($userId, $perPage = 15)
    {
        return Contact::where('user_id', $userId)
            ->with(['tags', 'device'])
            ->orderBy('last_interaction', 'desc')
            ->paginate($perPage);
    }

    /**
     * Search contacts
     */
    public function search($userId, string $search, $perPage = 15)
    {
        return Contact::where('user_id', $userId)
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            })
            ->with(['tags', 'device'])
            ->orderBy('name')
            ->paginate($perPage);
    }

    /**
     * Get contacts by tag
     */
    public function getByTag($userId, $tagId, $perPage = 15)
    {
        return Contact::whereHas('tags', function ($query) use ($tagId) {
            $query->where('contact_tag_id', $tagId);
        })
            ->where('user_id', $userId)
            ->with(['tags', 'device'])
            ->orderBy('name')
            ->paginate($perPage);
    }

    /**
     * Add tag to contact
     */
    public function addTag(Contact $contact, $tagId): void
    {
        if (!$contact->tags()->where('contact_tag_id', $tagId)->exists()) {
            $contact->tags()->attach($tagId);
        }
    }

    /**
     * Remove tag from contact
     */
    public function removeTag(Contact $contact, $tagId): void
    {
        $contact->tags()->detach($tagId);
    }

    /**
     * Create note for contact
     */
    public function createNote(Contact $contact, $userId, string $content, string $noteType = 'general'): ContactNote
    {
        return ContactNote::create([
            'contact_id' => $contact->id,
            'user_id' => $userId,
            'content' => $content,
            'note_type' => $noteType,
        ]);
    }

    /**
     * Update note
     */
    public function updateNote(ContactNote $note, string $content, string $noteType = null): ContactNote
    {
        $note->update([
            'content' => $content,
            'note_type' => $noteType ?? $note->note_type,
        ]);

        return $note;
    }

    /**
     * Delete note
     */
    public function deleteNote(ContactNote $note): void
    {
        $note->delete();
    }

    /**
     * Toggle note pin status
     */
    public function togglePinNote(ContactNote $note): bool
    {
        $note->update(['is_pinned' => !$note->is_pinned]);
        return $note->is_pinned;
    }

    /**
     * Block contact
     */
    public function block(Contact $contact): void
    {
        $contact->update(['is_blocked' => true]);
    }

    /**
     * Unblock contact
     */
    public function unblock(Contact $contact): void
    {
        $contact->update(['is_blocked' => false]);
    }

    /**
     * Delete contact
     */
    public function delete(Contact $contact): void
    {
        $contact->notes()->delete();
        $contact->tags()->detach();
        $contact->delete();
    }

    /**
     * Get contact statistics
     */
    public function getStatistics($userId): array
    {
        $totalContacts = Contact::where('user_id', $userId)->count();
        $activeContacts = Contact::where('user_id', $userId)
            ->whereNotNull('last_interaction')
            ->where('last_interaction', '>=', now()->subDays(30))
            ->count();
        $blockedContacts = Contact::where('user_id', $userId)
            ->where('is_blocked', true)
            ->count();

        return [
            'total' => $totalContacts,
            'active' => $activeContacts,
            'blocked' => $blockedContacts,
        ];
    }

    /**
     * Get or create predefined tags
     */
    public function getOrCreatePredefinedTags($userId): array
    {
        $tags = [];
        foreach (ContactTag::getPredefinedTags() as $tag) {
            $createdTag = ContactTag::firstOrCreate(
                ['user_id' => $userId, 'name' => $tag['name']],
                ['color' => $tag['color']]
            );
            $tags[] = $createdTag;
        }

        return $tags;
    }

    /**
     * Create custom tag
     */
    public function createTag($userId, string $name, string $color = '#6b7280', string $description = null): ContactTag
    {
        return ContactTag::create([
            'user_id' => $userId,
            'name' => $name,
            'color' => $color,
            'description' => $description,
        ]);
    }
}
