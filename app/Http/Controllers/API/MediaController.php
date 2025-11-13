<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MediaController extends Controller
{
    protected $mediaService;

    public function __construct(MediaService $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    public function index()
    {
        try {
            $files = $this->mediaService->getAll();
            return response()->json(['data' => $files]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:10240|mimes:jpeg,jpg,png,gif,webp,pdf,doc,docx,xls,xlsx'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $mediaFile = $this->mediaService->upload($request->file('file'));
            return response()->json([
                'message' => 'File uploaded successfully',
                'data' => [
                    'id' => $mediaFile->id,
                    'name' => $mediaFile->name,
                    'original_name' => $mediaFile->original_name,
                    'file_type' => $mediaFile->file_type,
                    'mime_type' => $mediaFile->mime_type,
                    'file_size' => $mediaFile->file_size,
                    'file_url' => $mediaFile->file_url,
                    'thumbnail_url' => $mediaFile->thumbnail_url,
                    'created_at' => $mediaFile->created_at
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $this->mediaService->delete($id);
            return response()->json(['message' => 'File deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}