<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `users` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('fullname', 100);
            $table->string('email', 191);
            $table->string('username', 50);
            $table->string('password', 255)->nullable();
            $table->tinyInteger('role')->default(1)->comment('0=admin, 1=utilisateur');
            $table->unsignedInteger('plan')->default(0);
            $table->dateTime('plan_end_date')->nullable();
            $table->enum('auth_method', ['form', 'google', 'facebook'])->default('form');
            $table->string('google_id', 100)->nullable();
            $table->string('facebook_id', 100)->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('reset_token', 100)->nullable();
            $table->dateTime('reset_token_expires_at')->nullable();
            $table->dateTime('email_verified_at')->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->tinyInteger('is_blocked')->default(0);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->string('admin_temp_password', 255)->nullable();
            $table->tinyInteger('portfolio_deja_cree')->default(0);
            $table->tinyInteger('portfolio_gratuit_utilise')->default(0);
            $table->tinyInteger('cv_gratuit_utilise')->default(0);
            $table->unique(['email'], 'email');
            $table->unique(['username'], 'username');
            $table->unique(['google_id'], 'google_id');
            $table->unique(['facebook_id'], 'facebook_id');
            $table->index(['plan'], 'fk_users_plan');
            });

            return;
        }

        if (! Schema::hasColumn('users', 'fullname')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('fullname', 100);
            });
        }

        if (! Schema::hasColumn('users', 'email')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('email', 191);
            });
        }

        if (! Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username', 50);
            });
        }

        if (! Schema::hasColumn('users', 'password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('password', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->tinyInteger('role')->default(1)->comment('0=admin, 1=utilisateur');
            });
        }

        if (! Schema::hasColumn('users', 'plan')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedInteger('plan')->default(0);
            });
        }

        if (! Schema::hasColumn('users', 'plan_end_date')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dateTime('plan_end_date')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'auth_method')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('auth_method', ['form', 'google', 'facebook'])->default('form');
            });
        }

        if (! Schema::hasColumn('users', 'google_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('google_id', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'facebook_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('facebook_id', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'avatar_url')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('avatar_url', 500)->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('phone', 30)->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'country')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('country', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'reset_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('reset_token', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'reset_token_expires_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dateTime('reset_token_expires_at')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'email_verified_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dateTime('email_verified_at')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->tinyInteger('is_active')->default(1);
            });
        }

        if (! Schema::hasColumn('users', 'is_blocked')) {
            Schema::table('users', function (Blueprint $table) {
                $table->tinyInteger('is_blocked')->default(0);
            });
        }

        if (! Schema::hasColumn('users', 'created_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('users', 'updated_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasColumn('users', 'admin_temp_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('admin_temp_password', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'portfolio_deja_cree')) {
            Schema::table('users', function (Blueprint $table) {
                $table->tinyInteger('portfolio_deja_cree')->default(0);
            });
        }

        if (! Schema::hasColumn('users', 'portfolio_gratuit_utilise')) {
            Schema::table('users', function (Blueprint $table) {
                $table->tinyInteger('portfolio_gratuit_utilise')->default(0);
            });
        }

        if (! Schema::hasColumn('users', 'cv_gratuit_utilise')) {
            Schema::table('users', function (Blueprint $table) {
                $table->tinyInteger('cv_gratuit_utilise')->default(0);
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
