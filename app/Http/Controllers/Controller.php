<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Rows on each page of every paginated list.
     */
    protected const int PER_PAGE = 25;
}
