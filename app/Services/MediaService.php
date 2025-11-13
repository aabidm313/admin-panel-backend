<?php

namespace App\Services;

use App\Models\MediaFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function upload($file)
    {
        // Validate file
        $this->validateFile($file);

        // Generate unique name
        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $fileName = Str::uuid() . '.' . $extension;

        // Store file
        $path = $file->storeAs('uploads', $fileName, 'public');

        // Determine file type
        $mimeType = $file->getMimeType();
        $fileType = $this->getFileType($mimeType);

        // For images, use the same file as thumbnail
        $thumbnailPath = null;
        if ($fileType === 'image') {
            $thumbnailPath = $path; // Use original image as thumbnail
        }

        // Save to database
        $mediaFile = MediaFile::create([
            'name' => $fileName,
            'original_name' => $originalName,
            'file_path' => $path,
            'file_type' => $fileType,
            'mime_type' => $mimeType,
            'file_size' => $file->getSize(),
            'thumbnail_path' => $thumbnailPath
        ]);

        // Send notification
        $this->notificationService->create([
            'title' => 'File Uploaded',
            'message' => "File '{$originalName}' has been uploaded successfully",
            'type' => 'success'
        ]);

        return $mediaFile;
    }

    public function getAll()
    {
        return MediaFile::orderBy('created_at', 'desc')->get()->map(function ($file) {
            return [
                'id' => $file->id,
                'name' => $file->name,
                'original_name' => $file->original_name,
                'file_type' => $file->file_type,
                'mime_type' => $file->mime_type,
                'file_size' => $file->file_size,
                'file_url' => $file->file_url,
                'thumbnail_url' => $file->thumbnail_url,
                'created_at' => $file->created_at
            ];
        });
    }

    public function delete($id)
    {
        $mediaFile = MediaFile::findOrFail($id);

        // Delete physical file
        Storage::disk('public')->delete($mediaFile->file_path);

        return $mediaFile->delete();
    }

    protected function validateFile($file)
    {
        $maxSize = 10 * 1024 * 1024; // 10MB
        $allowedTypes = [
            'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];

        if ($file->getSize() > $maxSize) {
            throw new \Exception('File size exceeds 10MB limit');
        }

        if (!in_array($file->getMimeType(), $allowedTypes)) {
            throw new \Exception('File type not allowed');
        }
    }

    protected function getFileType($mimeType)
    {
        if (strpos($mimeType, 'image/') === 0) {
            return 'image';
        } elseif ($mimeType === 'application/pdf') {
            return 'pdf';
        } elseif (in_array($mimeType, [
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ])) {
            return 'document';
        } elseif (in_array($mimeType, [
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ])) {
            return 'spreadsheet';
        }

        return 'other';
    }
}