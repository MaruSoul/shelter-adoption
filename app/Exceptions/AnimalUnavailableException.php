<?php

namespace App\Exceptions;

use RuntimeException;

/** Тварина вже не приймає анкет: її прилаштували, сховали або повернули на модерацію (FR-03, NFR-02). */
class AnimalUnavailableException extends RuntimeException {}
