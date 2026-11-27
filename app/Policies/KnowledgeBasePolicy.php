<?php

namespace App\Policies;

use App\Models\User;
use App\Models\KnowledgeBase;

class KnowledgeBasePolicy
{
    /**
     * Determine if user can view knowledge base.
     */
    public function view(User $user, KnowledgeBase $knowledgeBase): bool
    {
        return $user->id === $knowledgeBase->user_id;
    }

    /**
     * Determine if user can create knowledge base.
     */
    public function create(User $user): bool
    {
        $entitlements = app(\App\Services\EntitlementService::class);
        return $entitlements->limit($user, 'kb_documents_max', 0) > 0
            || $entitlements->limit($user, 'data_ai_entries_max', 0) > 0;
    }

    /**
     * Determine if user can update knowledge base.
     */
    public function update(User $user, KnowledgeBase $knowledgeBase): bool
    {
        return $user->id === $knowledgeBase->user_id;
    }

    /**
     * Determine if user can delete knowledge base.
     */
    public function delete(User $user, KnowledgeBase $knowledgeBase): bool
    {
        return $user->id === $knowledgeBase->user_id;
    }

    /**
     * Determine if user can manage documents.
     */
    public function manageDocuments(User $user, KnowledgeBase $knowledgeBase): bool
    {
        return $this->view($user, $knowledgeBase);
    }

    /**
     * Determine if user can add documents.
     */
    public function addDocument(User $user, KnowledgeBase $knowledgeBase): bool
    {
        if (!$this->view($user, $knowledgeBase)) {
            return false;
        }

        return !$knowledgeBase->isDocumentLimitReached() && !$knowledgeBase->isStorageLimitReached();
    }

    /**
     * Determine if user can delete documents.
     */
    public function deleteDocument(User $user, KnowledgeBase $knowledgeBase): bool
    {
        return $this->view($user, $knowledgeBase);
    }

    /**
     * Determine if user can manage FAQ.
     */
    public function manageFaq(User $user, KnowledgeBase $knowledgeBase): bool
    {
        return $this->view($user, $knowledgeBase);
    }

    /**
     * Determine if user can search knowledge base.
     */
    public function search(User $user, KnowledgeBase $knowledgeBase): bool
    {
        return $this->view($user, $knowledgeBase);
    }
}
