<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Models\Asset;

class CatalogController extends Controller {
    public function explore() {
        $assetModel = new \IndoFX\Models\Asset();
        
        // Pengecekan status gratis dari URL (?is_free=1) maupun Form Radio (?price_filter_radio=free)
        $isFree = (isset($_GET['is_free']) && $_GET['is_free'] == '1') || 
                  (isset($_GET['price_filter_radio']) && $_GET['price_filter_radio'] === 'free') 
                  ? '1' : '0';

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        if ($page < 1) $page = 1;
        $limit = 9;
    
        // Tangkap parameter URL
        $filters = [
            'q'             => is_string($_GET['q'] ?? '') ? trim($_GET['q']) : '',
            'category'      => is_array($_GET['category'] ?? null) ? $_GET['category'] : [],
            'min_price'     => is_numeric($_GET['min_price'] ?? null) ? (int) $_GET['min_price'] : '',
            'max_price'     => is_numeric($_GET['max_price'] ?? null) ? (int) $_GET['max_price'] : '',
            'is_free'       => $isFree,
            'pipeline'      => is_array($_GET['pipeline'] ?? null) ? $_GET['pipeline'] : [],
            'unity_version' => is_string($_GET['unity_version'] ?? '') ? $_GET['unity_version'] : '',
            'sort'          => is_string($_GET['sort'] ?? '') ? $_GET['sort'] : 'terbaru',
            'limit'         => $limit,
            'offset'        => ($page - 1) * $limit
        ];

        $filteredAssets = $assetModel->getFilteredAssets($filters);
        $totalAssetsCount = $assetModel->getTotalFilteredAssetsCount($filters);
        $totalPages = ceil($totalAssetsCount / $limit);

        $this->view('catalog/explore', [
            'title'       => 'Jelajahi Katalog IndoFX',
            'assets'      => $filteredAssets,
            'totalAssets' => $totalAssetsCount,
            'filters'     => $filters,
            'page'        => $page,
            'totalPages'  => $totalPages
        ]);
    }
}