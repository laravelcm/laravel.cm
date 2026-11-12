<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\SpamReport;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

interface SpamReportableContract
{
    public function getPathUrl(): string;

    /**
     * @return MorphMany<SpamReport, covariant Model>
     */
    public function spamReports(): MorphMany;
}
