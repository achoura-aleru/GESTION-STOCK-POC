<?php
require __DIR__ . '/includes/lib.php';
crud_page(['roles' => ['Vendeur'], 'table' => 'CLIENT', 'pk' => 'ID_CLI', 'title' => 'Clients',
    'fields' => ['NOM_CLI' => ['Nom', true, 50], 'CONT_CLI' => ['Contact', false, 14], 'ADR_CLI' => ['Adresse', false, 100]]]);
