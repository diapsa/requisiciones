<div style="position: relative; width: 100%; height: 100%; padding: 0 10mm; font-family: Arial, sans-serif; font-size: 8px; color: #003349;">
    <div style="display: flex; justify-content: space-between; margin-top: 4mm; padding: 4px 34px 0 0; border-top: 1px solid #0098e0;">
        <span><strong>{{ config('app.name') }}</strong> · Generado el {{ $generatedAt->format('d/m/Y H:i') }}</span>
        <span>Página @pageNumber de @totalPages</span>
    </div>
    <svg style="position: absolute; right: 0; bottom: 0; width: 70px; height: 34px;" viewBox="0 0 70 34" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="corner" x1="0" y1="1" x2="1" y2="0">
                <stop offset="0" stop-color="#0086c9" />
                <stop offset="1" stop-color="#2bb0ee" />
            </linearGradient>
        </defs>
        <path d="M70 0 C52 14 30 26 0 34 L70 34 Z" fill="url(#corner)" />
        <path d="M70 8 C56 18 40 27 18 34 L70 34 Z" fill="#003349" opacity=".85" />
    </svg>
</div>
