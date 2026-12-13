<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class QrController extends Controller
{
    /** GET /api/admin/qr?masa=5: o masanın menü bağlantısını taşıyan QR kodu (SVG). */
    public function __invoke(Request $request): Response
    {
        $data = $request->validate([
            'masa' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $url = config('app.frontend_url').'/?masa='.$data['masa'];

        // SVG: her boyutta keskin basılır, ek PHP eklentisi (imagick, gd) gerektirmez.
        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd));

        return response($writer->writeString($url), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
