<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A newsletter signup. Private data: no webhook, no public read. */
#[Fillable(['email', 'locale'])]
class NewsletterSubscriber extends Model {}
