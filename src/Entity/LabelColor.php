<?php

namespace App\Entity;

/**
 * The colors of the design system that a label can have. Text on each of them is coal.
 */
enum LabelColor: string
{
    case Paper = 'paper';
    case Board = 'board';
    case Mint = 'mint';
    case Signal = 'signal';
}
