<?php

namespace App\Http\Controllers\Debug;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\ImageToTextService;

class OcrPreviewController extends Controller
{
    public function handle(Request $request, ImageToTextService $imageToText)
    {
        $v = Validator::make($request->all(), [
            'image_url' => ['required', 'url'],
        ]);

        if ($v->fails()) {
            return response()->json(['errors' => $v->errors()], 422);
        }

        $imageUrl = $request->input('image_url');

        try {
            $ocrText = $imageToText->extractTextFromUrl($imageUrl);
        } catch (\Throwable $e) {
            return response()->json([
                'image_url' => $imageUrl,
                'error' => $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'image_url' => $imageUrl,
            'ocr_text' => $ocrText,
        ]);
    }
}
