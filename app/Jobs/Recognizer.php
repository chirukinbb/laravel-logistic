<?php

namespace App\Jobs;

use App\Events\Recognized;
use App\Models\Waybill;
use GPBMetadata\Google\Cloud\Aiplatform\V1\Openapi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Google\Client;
use Google\Service\Sheets;

class Recognizer implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(private int $id)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle()
    {

        $waybill = Waybill::findOrFail($this->id);
        $data = $this->recognize($waybill->path);
        $this->write($data);
        // сохраняем результат
        $waybill->update($data);

        broadcast(new Recognized($waybill->user_id));
    }

    private  function  recognize(string $path)
    {
        $array = explode('/', explode('.', $path)[0]);
        $response = Http::get('http://localhost:3000/recognize/'.end($array));

        return (array)json_decode($response->json()['result']);
    }

    private  function  write(array $data)
    {

        $client = new Client();
        $client->setAuthConfig(storage_path('app/google.json'));
        $client->addScope(Sheets::SPREADSHEETS);

        $service = new Sheets($client);

        $spreadsheetId = env('YOUR_SHEET_ID');
        $values = [[
            $data['number'] ?? '',   // A - ID
            '',                      // B - Клиент
            '',                      // C - Авто
            $data['path'] ?? '',     // D - CMR
            '',                      // E - Счёт
            $data['date_1'] ?? '',   // F - Дата загрузки
            $data['date_2'] ?? '',   // G - Дата разгрузки
            $data['country'] ?? '',  // H - Страна загрузки
            '',                      // I - Страна разгрузки
            '',                      // J - Км
            $data['price'] ?? '',    // K - Фрахт
            $data['currency'] ?? '', // L - Валюта
            '',                      // M - €/км
            '',                      // N - Ref
            '',                      // O - Груз
            $data['path'] ?? '',     // P - Link DOCS
            '',                      // Q - Топливо
            '',                      // R - Стоимость топлива
            '',                      // S - Водитель
            '',                      // T - Дороги
            $data['delay'] ?? '',    // U - Срок оплаты
            '',                      // V - Прибыль
        ]];

        $body = new \Google\Service\Sheets\ValueRange([
            'values' => $values
        ]);

        $service->spreadsheets_values->append(
            $spreadsheetId,
            'Лист1!A:V',
            $body,
            [
                'valueInputOption' => 'RAW',
                'insertDataOption' => 'INSERT_ROWS'
            ]
        );
    }
}
