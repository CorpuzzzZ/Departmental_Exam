<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDoctorsTable extends Migration
{
    public function up()
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->string('doctor_id')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('specialization');
            $table->text('qualifications');
            $table->string('email')->unique();
            $table->string('phone');
            $table->decimal('consultation_fee', 10, 2);
            $table->text('clinic_assignment');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('doctors');
    }
}