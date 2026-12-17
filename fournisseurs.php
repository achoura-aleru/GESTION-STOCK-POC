<?php
require __DIR__ . '/includes/lib.php';
crud_page(['roles' => ['Magasinier'], 'table' => 'FOURNISSEUR', 'pk' => 'ID_FOUR', 'title' => 'Fournisseurs',
    'fields' => ['NOM_FOUR' => ['Nom', true, 50], 'CONT_FOUR' => ['Contact', false, 14], 'ADR_FOUR' => ['Adresse', false, 100]]]);
