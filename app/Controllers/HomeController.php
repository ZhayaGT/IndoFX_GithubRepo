<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Models\Asset;

class HomeController extends Controller
{
    public function index()
    {
        // 1. Inisialisasi model Asset
        $assetModel = new Asset();

        // 2. Ambil data kategori & aset dari Supabase
        $categories   = $assetModel->getAvailableCategories();
        $latestAssets = $assetModel->getLatestAssets(4);
        $freeAssets   = $assetModel->getFreeAssets(4);

        // Menampilkan halaman beranda katalog
        $this->view('catalog/index', [
            'title'        => 'Beranda IndoFX',
            'categories'   => $categories,
            'latestAssets' => $latestAssets,
            'freeAssets'   => $freeAssets,
        ]);
    }
}
