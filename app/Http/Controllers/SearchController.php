<?php

namespace App\Http\Controllers;

use App\Services\SiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request, SiteSearch $search): JsonResponse
    {
        $term = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));

        $groups = array_map(fn (array $group) => $group + [
            'label' => __('ui.search_group_'.$group['type']),
        ], $search->search($term));

        return response()->json(['q' => $term, 'groups' => $groups]);
    }
}
