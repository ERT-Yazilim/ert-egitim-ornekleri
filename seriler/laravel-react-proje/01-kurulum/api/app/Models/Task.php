<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    /** Formdan toplu olarak doldurulabilecek alanlar. */
    protected $fillable = ['title', 'done'];

    /**
     * Yeni kayıtta varsayılan değerler. Veritabanındaki default(false)
     * yalnız kaydedilen satırda olur; create() dönüşünde de görünsün diye
     * burada da tanımlıyoruz.
     */
    protected $attributes = ['done' => false];

    /** done sütunu JSON'da 0/1 değil true/false olarak dönsün. */
    protected function casts(): array
    {
        return [
            'done' => 'boolean',
        ];
    }
}
