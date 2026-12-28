@props(['title', 'name', 'url', 'action'])
{{--
    An email of RecApp is a notebook: spine, cover and label are cells with a background, so they show with the images
    blocked too. Emails need tables, and styles inside the tags: themes/recapp.css holds them, Laravel copies them in.
--}}
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $title }}</title>
</head>
<body class="mail-desk">
    <table class="mail-desk" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="mail-around" align="center">
                <table class="mail-book" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td class="mail-spine mail-spine-top" width="16">&nbsp;</td>
                        <td class="mail-cover">
                            <p class="mail-brand">RECAPP.</p>
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td class="mail-label"><h1>{{ $title }}</h1></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="mail-spine mail-spine-bottom" width="16">&nbsp;</td>
                        <td class="mail-page">
                            <p class="mail-hello">Ciao {{ $name }},</p>
                            <p>{{ $slot }}</p>
                            <table class="mail-action" role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td><a href="{{ $url }}">{{ $action }}</a></td>
                                </tr>
                            </table>
                            <p class="mail-note">{{ $note }}</p>
                            <p class="mail-link">
                                Se il pulsante non funziona, copia e incolla questo collegamento nel browser:<br>
                                <a href="{{ $url }}">{{ $url }}</a>
                            </p>
                        </td>
                    </tr>
                </table>
                <p class="mail-sign">RecApp, apprendimento attivo per il Politecnico di Bari</p>
            </td>
        </tr>
    </table>
</body>
</html>
