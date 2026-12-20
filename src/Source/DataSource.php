<?php

declare(strict_types=1);

namespace App\Source;

/**
 * A registered data source (global, place-scoped or catalog-only). New sources implement this interface and are
 * discovered through the app.data.source tag; catalog, meta and status read the descriptor instead of hardcoded lists.
 */
interface DataSource
{
    public function descriptor(): SourceDescriptor;
}
