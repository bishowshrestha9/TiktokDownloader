<?php
namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Info(
 *     title="TikTok Video Downloader API",
 *     version="1.0.0",
 *     description="API for downloading TikTok videos without watermark.",
 *     @OA\Contact(
 *         email="support@example.com"
 *     )
 * )
 */

class DownloadController extends Controller
{
/**
 * @OA\Post(
 *     path="/api/download",
 *     summary="Download TikTok video",
 *     tags={"TikTok"},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\MediaType(
 *             mediaType="application/json",
 *             @OA\Schema(
 *                 required={"url"},
 *                 @OA\Property(
 *                     property="url",
 *                     type="string",
 *                     example="https://www.tiktok.com/@username/video/1234567890"
 *                 )
 *             )
 *         )
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Video data fetched successfully",
 *         @OA\JsonContent(
 *             @OA\Property(property="success", type="boolean", example=true),
 *             @OA\Property(property="data", type="object"),
 *             @OA\Property(property="message", type="string", example="Video data fetched successfully")
 *         )
 *     ),
 *     @OA\Response(
 *         response=400,
 *         description="Invalid TikTok URL",
 *         @OA\JsonContent(
 *             @OA\Property(property="error", type="string", example="Invalid TikTok URL")
 *         )
 *     ),
 *     @OA\Response(
 *         response=500,
 *         description="Failed to fetch video data",
 *         @OA\JsonContent(
 *             @OA\Property(property="error", type="string", example="Failed to fetch video data")
 *         )
 *     )
 * )
 */
    public function downloadTikTokVideo(Request $request)
    {
        $validatedURL = $request->validate([
            'url' => 'required|url',
        ]);

        if(!preg_match('/^(https?:\/\/)?(www\.)?tiktok\.com\/.+$/', $validatedURL['url'])) {
            return response()->json(['error' => 'Invalid TikTok URL'], 400);
        }
        $videoUrl = $validatedURL['url'];

        $response = Http::withHeaders([
            'X-RapidAPI-Key' => env('RAPID_API_KEY'),
            'X-RapidAPI-Host' => env('RAPID_API_HOST'),
        ])->get('https://tiktok-downloader-download-tiktok-videos-without-watermark.p.rapidapi.com/vid/index', [
            'url' => $videoUrl,
        ]);

        // Log the raw response for debugging
        Log::info('TikTok API raw response', ['body' => $response ? $response->body() : null]);

        if ($response && $response->successful()) {
            $json = $response->json();
            Log::info('TikTok API decoded JSON', ['json' => $json]);
            if (is_array($json) || is_object($json)) {
                return response()->json([
                    'success' => true,
                    'data' => $json,
                    'message' => 'Video data fetched successfully',
                ]);
            } else {
                return response()->json([
                    'error' => 'API returned invalid JSON',
                    'details' => $response->body(),
                ], 500);
            }
        } elseif ($response) {
            return response()->json([
                'error' => 'Failed to fetch video data',
                'details' => $response->body(),
            ], 500);
        } else {
            return response()->json(['error' => 'No response from external API'], 500);
        }
    }
}