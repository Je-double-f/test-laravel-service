<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    public function up(): void
    {
        DB::unprepared(
            <<<'SQL'
            CREATE TABLE users (
             id bigserial PRIMARY KEY,
             email varchar(254) NOT NULL UNIQUE,
             password_hash varchar(255) NOT NULL,
             role varchar(16) NOT NULL CHECK (role IN ('ADMIN','SUPER_ADMIN')),
             status varchar(16) NOT NULL CHECK (status IN ('PENDING','ACTIVE','BLOCKED')),
             telegram_id bigint UNIQUE CHECK (telegram_id > 0),
             created_at timestamptz NOT NULL DEFAULT now()
            );
            CREATE TABLE auth_sessions (
             id char(32) PRIMARY KEY,
             user_id bigint NOT NULL REFERENCES users ON DELETE CASCADE,
             digest char(64) UNIQUE NOT NULL,
             expires_at bigint NOT NULL
            );
            CREATE INDEX sessions_owner ON auth_sessions(user_id);
            CREATE TABLE one_time_codes (
             user_id bigint NOT NULL REFERENCES users ON DELETE CASCADE,
             purpose varchar(16) NOT NULL CHECK (purpose IN ('link','reset')),
             digest char(64) UNIQUE NOT NULL,
             expires_at bigint NOT NULL,
             PRIMARY KEY(user_id, purpose)
            );
            CREATE TABLE events (
             id bigserial PRIMARY KEY,
             fingerprint char(64) UNIQUE NOT NULL,
             severity smallint NOT NULL,
             source varchar(12) NOT NULL,
             code varchar(80) NOT NULL,
             trace jsonb NOT NULL,
             first_seen_at timestamptz NOT NULL DEFAULT now(),
             last_seen_at timestamptz NOT NULL DEFAULT now(),
             occurrences_count bigint NOT NULL DEFAULT 1,
             window_start bigint NOT NULL,
             hits bigint NOT NULL DEFAULT 1
            );
            CREATE INDEX events_recent ON events (last_seen_at DESC,id DESC);
            CREATE INDEX events_prune ON events (severity,last_seen_at);
            CREATE TABLE event_counts (
             event_id bigint NOT NULL REFERENCES events ON DELETE CASCADE,
             minute timestamptz NOT NULL,
             amount bigint NOT NULL DEFAULT 1,
             PRIMARY KEY (event_id,minute)
            );
            CREATE INDEX event_counts_recent ON event_counts(minute);
            CREATE TABLE deliveries (
             id bigserial PRIMARY KEY,
             event_id bigint NOT NULL REFERENCES events ON DELETE CASCADE,
             user_id bigint NOT NULL REFERENCES users ON DELETE CASCADE,
             chat_id bigint NOT NULL,
             window_start bigint NOT NULL,
             kind varchar(10) NOT NULL CHECK (kind IN ('first','summary')),
             amount bigint NOT NULL,
             due_at bigint NOT NULL,
             lease varchar(32),
             leased_until bigint NOT NULL DEFAULT 0,
             outcome varchar(12),
             UNIQUE(event_id,user_id,window_start,kind)
            );
            CREATE INDEX alerts_pending ON deliveries(due_at,id) WHERE outcome IS NULL;
            SQL
            ,
        );
    }

    public function down(): void
    {
        DB::unprepared(
            'DROP TABLE deliveries, event_counts, events, one_time_codes, auth_sessions, users',
        );
    }
};
