
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Outfit Suggestions | Veste</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f6f3;
            color: #292929;
            padding: 32px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        .outfits {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-top: 24px;
        }

        .outfit-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 12px #00000010;
        }

        button {
            padding: 12px 20px;
            background: #333;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        .item {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
    </style>
</head>

<body>
<div class="container">

    <h1>Outfit Suggestions</h1>

    <p>
        Discover new combinations from your wardrobe.
    </p>

    <button id="generateBtn">
        Generate Outfits
    </button>

    <p id="status" role="status"></p>

    <div id="outfits" class="outfits"></div>

</div>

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
            { headers: { 'Accept': 'application/json' } }
        );

        if (!response.ok) {
            throw new Error('Unable to generate suggestions.');
        }

        const data = await response.json();

        if (data.suggestions.length === 0) {
            status.textContent =
                'Add more clothing to get outfit suggestions!';
            return;
        }

        status.textContent =
            `${data.suggestions.length} outfits found!`;

        data.suggestions.forEach((outfit, index) => {
            const card = document.createElement('div');
            card.className = 'outfit-card';

            const title = document.createElement('h3');
            title.textContent = `Outfit ${index + 1}`;
            card.appendChild(title);

            outfit.items.forEach(item => {
                const row = document.createElement('div');
                row.className = 'item';
                row.textContent =
                    `${item.name} (${item.colour})`;
                card.appendChild(row);
            });

            container.appendChild(card);
        });

    } catch (error) {
        status.textContent = error.message;
    } finally {
        button.disabled = false;
    }
});
</script>

</body>
</html>
