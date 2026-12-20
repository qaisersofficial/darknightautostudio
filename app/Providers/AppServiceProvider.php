<?php

namespace App\Providers;

use App\Mail\Transport\GmailTransport;
use App\Models\Page;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\LockTables;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\TransportInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Built files are linked from the root, without a host name, so cached
        // pages don't depend on the request that happened to build them.
        Vite::createAssetPathsUsing(fn (string $path): string => '/'.$path);

        Event::listen(MigrationsEnded::class, LockTables::class);

        // Brevo's web API. The request is waiting while an email is sent, so
        // don't wait long for it.
        Mail::extend('brevo', fn (): TransportInterface => (new BrevoTransportFactory(client: HttpClient::create(['timeout' => 10])))
            ->create(new Dsn('brevo+api', 'default', (string) config('services.brevo.key'))));

        // Gmail's web API, for sending from a Google account.
        Mail::extend('gmail', fn (): TransportInterface => new GmailTransport(
            (string) config('services.gmail.client_id'),
            (string) config('services.gmail.client_secret'),
            (string) config('services.gmail.refresh_token'),
        ));

        Password::defaults(fn (): Password => Password::min(User::PASSWORD_LENGTH));

        // Every page shows the business details and the services menu. Both are
        // cached, so the "not found" page doesn't wake the database.
        View::composer('components.layout', function (\Illuminate\View\View $view): void {
            $view->with(['settings' => Setting::current(), 'menu' => Service::menu(), 'subscribe' => Page::cached('subscribe')]);
        });
    }
}
