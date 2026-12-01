<?php

namespace App\Models;

class Ocorrencia extends Model
{
    protected $table = 'ocorrencias';
    protected $casts = ['data' => 'date'];
}
