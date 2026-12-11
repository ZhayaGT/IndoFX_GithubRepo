<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Models\Asset;

class CatalogController extends Controller
{
    public function explore()
    {
        $assetModel = new Asset();

        $isFree = ((isset($_GET['is_free']) && (string) $_GET['is_free'] === '1') ||
                  (isset($_GET['price_filter_radio']) && $_GET['price_filter_radio'] === 'free'))
                  ? '1' : '0';

        $page  = max(1, (int) ($_GET['page'] ?? 1));
        $limit = 9;

        $allowedSorts = ['terbaru', 'populer', 'harga_rendah', 'harga_tinggi'];
        $sort         = is_string($_GET['sort'] ?? '') && in_array($_GET['sort'], $allowedSorts, true)
            ? $_GET['sort']
            : 'terbaru';

        $rawCategories = is_array($_GET['category'] ?? null)
            ? array_values(array_filter($_GET['category'], 'is_string'))
            : [];

        $filters = [
            'q'             => is_string($_GET['q'] ?? '') ? trim($_GET['q'] ?? '') : '',
            'category'      => $rawCategories,
            'min_price'     => ($isFree === '0' && is_numeric($_GET['min_price'] ?? null)) ? max(0, (int) $_GET['min_price']) : '',
            'max_price'     => ($isFree === '0' && is_numeric($_GET['max_price'] ?? null)) ? max(0, (int) $_GET['max_price']) : '',
            'is_free'       => $isFree,
            'pipeline'      => is_array($_GET['pipeline'] ?? null) ? array_values(array_filter($_GET['pipeline'], 'is_string')) : [],
            'unity_version' => is_string($_GET['unity_version'] ?? '') ? trim($_GET['unity_version'] ?? '') : '',
            'sort'          => $sort,
            'limit'         => $limit,
            'offset'        => ($page - 1) * $limit,
        ];

        $totalAssetsCount = $assetModel->getTotalFilteredAssetsCount($filters);
        $totalPages       = max(1, (int) ceil($totalAssetsCount / $limit));
        if ($page > $totalPages) {
            $page              = $totalPages;
            $filters['offset'] = ($page - 1) * $limit;
        }

        $filteredAssets = $assetModel->getFilteredAssets($filters);
        $categories     = $assetModel->getAvailableCategories();
        $unityVersions  = $assetModel->getAvailableUnityVersions();

        $this->view('catalog/explore', [
            'title'         => 'Jelajahi Katalog IndoFX',
            'assets'        => $filteredAssets,
            'totalAssets'   => $totalAssetsCount,
            'categories'    => $categories,
            'unityVersions' => $unityVersions,
            'filters'       => $filters,
            'page'          => $page,
            'totalPages'    => $totalPages,
        ]);
    }
}
