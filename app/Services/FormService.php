<?php

namespace App\Services;

use App\Models\Form;
use App\Models\FormField;
use Illuminate\Support\Facades\DB;

class FormService
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Create form
            $form = Form::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'] ?? true
            ]);

            // Create form fields
            if (isset($data['fields']) && is_array($data['fields'])) {
                foreach ($data['fields'] as $index => $field) {
                    FormField::create([
                        'form_id' => $form->id,
                        'label' => $field['label'],
                        'type' => $field['type'],
                        'placeholder' => $field['placeholder'] ?? null,
                        'is_required' => $field['is_required'] ?? false,
                        'options' => $field['options'] ?? null,
                        'order' => $field['order'] ?? $index
                    ]);
                }
            }

            // Send notification
            $this->notificationService->create([
                'title' => 'New Form Created',
                'message' => "Form '{$form->name}' has been created successfully",
                'type' => 'success'
            ]);

            return $form->load('fields');
        });
    }

    public function getAll()
    {
        return Form::with('fields')->orderBy('created_at', 'desc')->get();
    }

    public function getById($id)
    {
        return Form::with('fields')->findOrFail($id);
    }

    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $form = Form::findOrFail($id);
            
            $form->update([
                'name' => $data['name'] ?? $form->name,
                'description' => $data['description'] ?? $form->description,
                'is_active' => $data['is_active'] ?? $form->is_active
            ]);

            // Update fields if provided
            if (isset($data['fields'])) {
                // Delete existing fields
                $form->fields()->delete();

                // Create new fields
                foreach ($data['fields'] as $index => $field) {
                    FormField::create([
                        'form_id' => $form->id,
                        'label' => $field['label'],
                        'type' => $field['type'],
                        'placeholder' => $field['placeholder'] ?? null,
                        'is_required' => $field['is_required'] ?? false,
                        'options' => $field['options'] ?? null,
                        'order' => $field['order'] ?? $index
                    ]);
                }
            }

            return $form->load('fields');
        });
    }

    public function delete($id)
    {
        $form = Form::findOrFail($id);
        return $form->delete();
    }

    public function updateFieldOrder($formId, array $fieldOrders)
    {
        foreach ($fieldOrders as $order) {
            FormField::where('id', $order['id'])
                ->where('form_id', $formId)
                ->update(['order' => $order['order']]);
        }

        return $this->getById($formId);
    }
}