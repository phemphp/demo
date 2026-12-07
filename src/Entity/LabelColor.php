<?php

namespace App\Entity;

enum LabelColor: string
{
    case Paper = 'paper';
    case Board = 'board';
    case Mint = 'mint';
    case Signal = 'signal';
}
