<?php

namespace App\Enums;

enum AiIndexingStatus: string
{
    case NotRequested = 'not_requested';
    case Queued = 'queued';
    case Extracting = 'extracting';
    case Describing = 'describing';
    case Embedding = 'embedding';
    case Indexed = 'indexed';
    case SkippedType = 'skipped_type';
    case SkippedSize = 'skipped_size';
    case NotConsented = 'not_consented';
    case Failed = 'failed';
}
