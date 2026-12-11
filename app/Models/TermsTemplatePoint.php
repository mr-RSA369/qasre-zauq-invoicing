<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TermsTemplatePoint extends Model
{
    protected $fillable = ['terms_template_id', 'point', 'sort_order'];

    public function template(): BelongsTo
    {
        return $this->belongsTo(TermsTemplate::class, 'terms_template_id');
    }
}
