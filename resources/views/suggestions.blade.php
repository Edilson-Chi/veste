
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Outfit Suggestions | Veste</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 40px 20px;
            background: #f7f5ef;
            color: #23382e;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1 {
            font-size: 2.2rem;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #667568;
            margin-bottom: 28px;
        }

        button {
            background: #244b3b;
            color: white;
            border: 0;
            border-radius: 10px;
            padding: 13px 24px;
            font-size: 1rem;
            cursor: pointer;
        }

        button:hover { background: #34634e; }
        button:disabled { opacity: .6; cursor: wait; }

        #status { margin-top: 20px; }

        .outfits {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(260px, 1fr));
            gap: 24px;
            margin-top: 24px;
        }

        .outfit-card {
            background: white;
            padding: 20px;
            border-radius: 18px;
            box-shadow: 0 5px 20px #0000000d;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.1rem;
        }

        .score {
            background: #f1e7c5;
            color: #69551f;
            padding: 7px 10px;
            border-radius: 20px;
            font-size: .8rem;
            white-space: nowrap;
        }

        .items {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .item {
            min-width: 0;
        }

        .item-image {
            width: 100%;
            aspect-ratio: 1;
            object-fit: contain;
            background: #f4f2ed;
            border-radius: 12px;
        }

        .placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            color: #88968b;
            font-size: 2rem;
        }

        .item-name {
            font-size: .88rem;
            font-weight: bold;
            margin: 9px 0 3px;
        }

        .item-colour {
            color: #748075;
            font-size: .78rem;
            margin: 0;
            text-transform: capitalize;
        }
    </style>
</head>
<body>
<main class="container">
    <h1>Outfit Suggestions</h1>

    <p class="subtitle">
        Discover new combinations from your wardrobe.
    </p>

    <button id="generateBtn" type="button">
        Generate Outfits
    </button>

    <p><a href="{{ route('preferences.edit') }}">Suggestion preferences</a> · <a href="{{ route('profile.edit') }}">Change forecast city</a></p>
    <p id="status" role="status" aria-live="polite"></p>

    <div id="outfits" class="outfits"></div>
</main>

<script>
const button = document.getElementById('generateBtn');
const container = document.getElementById('outfits');
const status = document.getElementById('status');

button.addEventListener('click', async () => {
    button.disabled = true;
    status.textContent = 'Generating suggestions...';
    container.replaceChildren();

    try {
        const response = await fetch(
            @json(route('suggestions.generate')),
            { headers: { Accept: 'application/json' } }
        );

        if (!response.ok) {
            throw new Error('Unable to generate suggestions.');
        }

        const data = await response.json();

        if (!Array.isArray(data.suggestions)) {
            throw new Error('Invalid suggestions response.');
        }

        if (data.suggestions.length === 0) {
            status.textContent =
                'Add more clothing to get outfit suggestions!';
            return;
        }

        status.textContent =
            `${data.suggestions.length} outfits found!`;

        if (data.forecast) {
            status.textContent += ' ' + data.forecast + ' (Open-Meteo)';
        } else if (data.weather_enabled) {
            status.textContent += ' Forecast unavailable. Showing wardrobe suggestions.';
        }

        data.suggestions.forEach((outfit, index) => {
            const card = document.createElement('article');
            card.className = 'outfit-card';

            const header = document.createElement('div');
            header.className = 'card-header';

            const title = document.createElement('h2');
            title.textContent = `Outfit ${index + 1}`;

            const score = document.createElement('span');
            score.className = 'score';
            score.textContent = `Score ${outfit.score}`;

            header.append(title, score);
            card.appendChild(header);

            const items = document.createElement('div');
            items.className = 'items';

            outfit.items.forEach(item => {
                const tile = document.createElement('div');
                tile.className = 'item';

                const placeholder = document.createElement('div');
                placeholder.className =
                    'item-image placeholder';
                placeholder.textContent = '✦';
                placeholder.setAttribute(
                    'aria-label', 'No clothing image available'
                );

                if (item.image_url) {
                    const image = document.createElement('img');
                    image.className = 'item-image';
                    image.src = item.image_url;
                    image.alt = item.name;
                    image.loading = 'lazy';
                    image.onerror = () => {
                        image.replaceWith(placeholder);
                    };
                    tile.appendChild(image);
                } else {
                    tile.appendChild(placeholder);
                }

                const name = document.createElement('p');
                name.className = 'item-name';
                name.textContent = item.name;

                const colour = document.createElement('p');
                colour.className = 'item-colour';
                colour.textContent =
                    `${item.category} · ${item.colour}`;

                tile.append(name, colour);
                items.appendChild(tile);
            });

            card.appendChild(items);
            container.appendChild(card);
        });

    } catch (error) {
        status.textContent =
            error instanceof Error
                ? error.message
                : 'Unable to generate suggestions.';
    } finally {
        button.disabled = false;
    }
});
</script>
</body>
</html>
