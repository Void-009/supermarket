<?php

namespace App\Http\Controllers;

use App\Models\HeroCollection;

class CollectionController extends Controller
{
    public function show(HeroCollection $heroCollection)
    {
        $items = $heroCollection->is_active
            ? $heroCollection->storefrontItems()
            : collect();

        return view('collection.show', [
            'title' => $heroCollection->displayTitle(),
            'items' => $items,
        ]);
    }
}
