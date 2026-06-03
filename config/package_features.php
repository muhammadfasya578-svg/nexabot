<?php

/**
 * NexaBot Package Feature Flags
 *
 * This file defines feature limits & capabilities per subscription package.
 * Controller and views read from this config via config('package_features.{slug}.{key}').
 * Add new flags here; no controller changes required.
 */

return [

    'basic' => [
        'prompt_max_length'     => 1000,
        'kb_documents_max'      => 20,
        'whatsapp_devices_max'  => 1,
        'template_access'       => 'basic',   // templates available to this package
        'custom_variables'      => false,
        'advanced_prompt'       => false,
        'workflow_ai'           => false,
        'multi_agent'           => false,
        'response_style'        => false,
        'response_length'       => false,
        'clone_template'        => false,
        'export_template'       => false,
        'prompt_versioning'     => false,
        'ai_routing'            => false,
        'department_ai'         => false,
    ],

    'pro' => [
        'prompt_max_length'     => 5000,
        'kb_documents_max'      => 200,
        'whatsapp_devices_max'  => 3,
        'template_access'       => 'pro',
        'custom_variables'      => true,
        'advanced_prompt'       => true,
        'workflow_ai'           => false,
        'multi_agent'           => false,
        'response_style'        => true,
        'response_length'       => true,
        'clone_template'        => false,
        'export_template'       => false,
        'prompt_versioning'     => false,
        'ai_routing'            => false,
        'department_ai'         => false,
    ],

    // smart-admission maps to pro
    'smart-admission' => [
        'prompt_max_length'     => 5000,
        'kb_documents_max'      => 200,
        'whatsapp_devices_max'  => 5,
        'template_access'       => 'pro',
        'custom_variables'      => true,
        'advanced_prompt'       => true,
        'workflow_ai'           => false,
        'multi_agent'           => false,
        'response_style'        => true,
        'response_length'       => true,
        'clone_template'        => false,
        'export_template'       => false,
        'prompt_versioning'     => false,
        'ai_routing'            => false,
        'department_ai'         => false,
    ],

    'business' => [
        'prompt_max_length'     => 99999,
        'kb_documents_max'      => 999999,
        'whatsapp_devices_max'  => 10,
        'template_access'       => 'business',
        'custom_variables'      => true,
        'advanced_prompt'       => true,
        'workflow_ai'           => true,
        'multi_agent'           => true,
        'response_style'        => true,
        'response_length'       => true,
        'clone_template'        => true,
        'export_template'       => true,
        'prompt_versioning'     => true,
        'ai_routing'            => true,
        'department_ai'         => true,
    ],

    // Fallback for users with no subscription
    'default' => [
        'prompt_max_length'     => 500,
        'kb_documents_max'      => 5,
        'whatsapp_devices_max'  => 0,
        'template_access'       => 'basic',
        'custom_variables'      => false,
        'advanced_prompt'       => false,
        'workflow_ai'           => false,
        'multi_agent'           => false,
        'response_style'        => false,
        'response_length'       => false,
        'clone_template'        => false,
        'export_template'       => false,
        'prompt_versioning'     => false,
        'ai_routing'            => false,
        'department_ai'         => false,
    ],
];
