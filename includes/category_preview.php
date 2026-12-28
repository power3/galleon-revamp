<?php
// Build the proposed navigation in memory. Real catalogue links retain their IDs.
function previewCategories($catalogue) {
	$byId = array_column($catalogue, null, 'category_id');
	$sections = [];
	if (isset($byId[72])) {
		$sections[] = ['icon' => 'toys'] + $byId[72];
	}
	$sections[] = [
		'icon' => 'housewares',
		'category_name' => 'Housewares',
		'sub_categories' => isset($byId[20]) ? [$byId[20]] : [],
	];
	if (isset($byId[73])) {
		$sections[] = ['icon' => 'confectionery'] + $byId[73];
	}
	$introductions = [
		'garments' => ['Garments', 'Looking for garments for your collection? Tell us about the styles, fabrics and sizes you need.'],
		'gifts' => ['Gifts and premiums', 'Planning a promotion or an event? Tell us who the gifts are for, your budget per item and the date you need them.'],
		'sports' => ['Sports', 'Tell us which sport you’re buying for, who will use the equipment and how many items you need.'],
		'stationery' => ['Stationery', 'Looking for stationery for school, the office or a promotion? Send us your item list and any printing requirements.'],
		'raw-materials' => ['Raw materials', 'Tell us which material you need, its intended use and the quantity. Include a grade or specification if you have one.'],
	];
	foreach ($introductions as $icon => [$name, $intro]) {
		$sections[] = ['icon' => $icon, 'category_name' => $name, 'intro' => $intro, 'sub_categories' => []];
	}
	return $sections;
}

// Select only known preview sections. Existing catalogue IDs take precedence.
function previewSelection($sections, $tree, $section) {
	foreach ($sections as $position => $item) {
		if ($tree) {
			$ids = array_column($item['sub_categories'], 'category_id');
			$ids[] = $item['category_id'] ?? null;
			if (in_array($tree[0]['category_id'], $ids)) {
				return $position;
			}
		} elseif (!isset($item['category_id']) && $item['icon'] === $section) {
			return $position;
		}
	}
	return null;
}

function previewIcon($name) {
	return '<svg class="category-icon" aria-hidden="true" focusable="false" viewBox="0 0 80 80">' .
		'<use href="images/category-icons.svg#' . $name . '"></use></svg>';
}
