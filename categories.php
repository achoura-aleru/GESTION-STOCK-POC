<?php
require __DIR__ . '/includes/lib.php';
crud_page(['roles' => ['Magasinier'], 'table' => 'CATEGORIE', 'pk' => 'ID_CAT', 'title' => 'Catégories',
    'fields' => ['NOM_CAT' => ['Nom de la catégorie', true, 50]]]);
