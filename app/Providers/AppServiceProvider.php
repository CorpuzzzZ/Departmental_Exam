<?php
// app/Providers/AppServiceProvider.php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;

class AppServiceProvider extends ServiceProvider
{
    public function boot()
    {
        // Add whereDate method to Collection to prevent errors
        Collection::macro('whereDate', function ($key, $operator = null, $value = null) {
            if (func_num_args() === 2) {
                $value = $operator;
                $operator = '=';
            }
            
            return $this->filter(function ($item) use ($key, $operator, $value) {
                $itemValue = data_get($item, $key);
                
                // Convert DateTime to string for comparison
                if ($itemValue instanceof \DateTimeInterface) {
                    $itemValue = $itemValue->format('Y-m-d');
                }
                
                // Convert value to string if it's a DateTime
                if ($value instanceof \DateTimeInterface) {
                    $value = $value->format('Y-m-d');
                }
                
                switch ($operator) {
                    case '=':
                        return $itemValue == $value;
                    case '!=':
                        return $itemValue != $value;
                    case '>':
                        return $itemValue > $value;
                    case '<':
                        return $itemValue < $value;
                    case '>=':
                        return $itemValue >= $value;
                    case '<=':
                        return $itemValue <= $value;
                    default:
                        return false;
                }
            });
        });
    }
}