import fs from 'fs';
import express from 'express';
import path from 'path';
import { fileURLToPath } from 'url';
import 'dotenv/config';

// Для работы с __dirname в ES модулях
const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const port = process.env.PORT || 3000;

// Эндпоинт для распознавания документа
app.get('/recognize/:text', async (req, res) => {
    try {
        const { text } = req.params;
        // Пути к файлам (можно настроить через переменные окружения)
        const pdfPath = __dirname+'/storage/app/public/waybills/'+text+'.pdf';
        const promptPath = __dirname+'/waybill.prompt.txt';

        // Чтение и кодирование PDF
        const pdfBuffer = await fs.promises.readFile(pdfPath);
        const base64PDF = pdfBuffer.toString('base64');

        // Чтение промпта
        const promptText = await fs.promises.readFile(promptPath, 'utf-8');

        // Формирование запроса к OpenRouter
        const response = await fetch('https://openrouter.ai/api/v1/chat/completions', {
            method: 'POST',
            headers: {
                Authorization: `Bearer `+process.env.OPENROUTER_API_KEY,
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                model: process.env.OPENROUTER_LLM,
                messages: [
                    {
                        role: 'user',
                        content: [
                            {
                                type: 'text',
                                text: promptText,
                            },
                            {
                                type: 'file',
                                file: {
                                    filename: text+'.pdf',
                                    file_data: 'data:application/pdf;base64,' + base64PDF,
                                },
                            },
                        ],
                    },
                ],
                plugins: [
                    {
                        id: 'file-parser',
                        pdf: { engine: 'pdf-text' },
                    },
                ],
            }),
        });

        if (!response.ok) {
            const errorData = await response.text();
            return res.status(response.status).json({ error: errorData });
        }

        const data = await response.json();
        const content = data.choices?.[0]?.message?.content || 'No content returned';
        res.json({ result: content });
    } catch (error) {
        console.error('Error:', error);
        res.status(500).json({ error: error.message });
    }
});

app.listen(port, () => {
    console.log(`Server running on port ${port}`);
});
/*
{
"number": "005930/S/2026",
"date_1": "2026-02-20",
"date_2": "2026-02-25",
"city": "Mondeville",
"country": "France",
"price": "320.00",
"currency": "EUR",
"delay": "55"
}

* */