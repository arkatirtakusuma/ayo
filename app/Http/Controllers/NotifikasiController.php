<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function list(Request $request)
    {
        $user = $request->user();

        $items = Notifikasi::where('id_user', $user->id)
            ->whereNull('archived_at')
            ->orderByDesc('terkirim_pada')
            ->limit(10)
            ->get();

        // Track URL yang sudah punya link aktif — hanya yang TERBARU per URL
        $urlTerpakai = [];

        $mapped = $items->map(function ($n) use (&$urlTerpakai) {
            $urlPath = $this->stripHost($n->url);
            $belumDibaca = $n->dibaca_pada === null;
            $sudahAdaLink = $urlPath && in_array($urlPath, $urlTerpakai, true);

            $linkAktif = $urlPath !== null && $belumDibaca && ! $sudahAdaLink;

            if ($linkAktif) {
                $urlTerpakai[] = $urlPath;
            }

            return [
                'id' => $n->id,
                'jenis' => $n->jenis,
                'pesan' => $n->pesan,
                'url' => $urlPath,
                'link_aktif' => $linkAktif,
                'dibaca' => ! $belumDibaca,
                'terkirim_pada' => $n->terkirim_pada?->diffForHumans() ?? '',
            ];
        });

        $unreadCount = Notifikasi::where('id_user', $user->id)
            ->whereNull('archived_at')
            ->whereNull('dibaca_pada')
            ->count();

        return response()->json([
            'notifikasi' => $mapped,
            'unread_count' => $unreadCount,
        ]);
    }

    public function markRead(Request $request, int $id)
    {
        $user = $request->user();
        $notif = Notifikasi::where('id_user', $user->id)->findOrFail($id);

        if ($notif->dibaca_pada === null) {
            $notif->forceFill(['dibaca_pada' => now()])->save();
        }

        $unreadCount = Notifikasi::where('id_user', $user->id)
            ->whereNull('archived_at')
            ->whereNull('dibaca_pada')
            ->count();

        return response()->json([
            'success' => true,
            'unread_count' => $unreadCount,
            'url' => $this->stripHost($notif->url),
        ]);
    }

    public function markAllRead(Request $request)
    {
        $user = $request->user();

        Notifikasi::where('id_user', $user->id)
            ->whereNull('archived_at')
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return response()->json(['success' => true, 'unread_count' => 0]);
    }

    private function stripHost(?string $url): ?string
    {
        if (! $url) return null;
        $path = parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);
        return ($path ?? '/') . ($query ? '?' . $query : '');
    }
}