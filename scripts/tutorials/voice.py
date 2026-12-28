"""Legge le frasi dei video con Qwen3-TTS (Apache 2.0), sul computer di chi li gira: nessun testo esce da qui.

    python voice.py lines.json      # [["file.wav", "frase"], ...]

La voce non è di nessuno: è stata descritta a parole al modello VoiceDesign e il risultato è voice.flac.
Il modello Base la imita, così tutte le frasi, anche quelle aggiunte fra un anno, hanno la stessa voce.
Ogni lettura è diversa: una frase riuscita male si rifà cancellando il suo file WAV.
Con una scheda grafica una frase richiede qualche secondo, senza anche un minuto. Su Windows pip installa la versione
senza: si cambia con `pip install torch torchaudio --index-url https://download.pytorch.org/whl/cu126`.
"""
import json
import pathlib
import re
import sys

import numpy as np
import soundfile
import torch
import truststore

truststore.inject_into_ssl()  # the certificates the operating system trusts, also behind an antivirus

from qwen_tts import Qwen3TTSModel  # noqa: E402

SAMPLE = pathlib.Path(__file__).with_name("voice.flac")
SAMPLE_TEXT = (
    "Ciao! In questo video vediamo come si usa il sito, un passo alla volta. Scegli il corso, apri gli appunti e, "
    "quando hai finito di leggere, rispondi alle domande: così ricordi meglio quello che hai studiato."
)
RATE = 24000
GROUP = 24
FRAMES = 12.5  # of sound per second, one for each step of the model

# Come si pronuncia quello che si scrive in un altro modo.
SOUNDS = {
    r"RecApp": "Recàpp",
    r"\b[Bb]adge": "bedg",
    r"\b[Dd]ashboard": "dèshbord",
    r"\b[Ee]mail": "imeil",
    r"\bfile\b": "fàil",
    r"Spaced Retrieval": "Spèist Ritrìval",
    r"studenti\.poliba\.it": "studenti punto poliba punto it",
    r"(\d+)%": r"\1 per cento",
}


def spoken(text: str) -> str:
    for written, sound in SOUNDS.items():
        text = re.sub(written, sound, text)
    return text


def finished(sound: np.ndarray) -> np.ndarray:
    """Senza il silenzio prima e dopo, e tutte allo stesso volume."""
    loud = np.flatnonzero(np.abs(sound) > 0.012)
    sound = sound[max(0, loud[0] - RATE // 25) : loud[-1] + RATE // 9]
    level = np.sqrt(np.mean(np.square(sound[np.abs(sound) > 0.012])))
    return sound * min(0.1 / level, 0.9 / np.abs(sound).max())


lines = json.loads(pathlib.Path(sys.argv[1]).read_text(encoding="utf-8"))
graphics = torch.cuda.is_available()
torch.seed()
model = Qwen3TTSModel.from_pretrained(
    "Qwen/Qwen3-TTS-12Hz-1.7B-Base",
    device_map="cuda:0" if graphics else "cpu",
    dtype=torch.bfloat16 if graphics else torch.float32,
    attn_implementation="sdpa",
)
# The sounds of a group are built one by one: all together they need 10 GB on the graphics card.
decode_all = model.model.speech_tokenizer.decode
model.model.speech_tokenizer.decode = lambda items: ([decode_all([item])[0][0] for item in items], RATE)
voice = model.create_voice_clone_prompt(ref_audio=str(SAMPLE), ref_text=SAMPLE_TEXT)

# Lines of similar length together: a group lasts as long as its longest line.
lines.sort(key=lambda line: len(line[1]))
total = len(lines)
turn = 0
while lines:
    group = lines[:GROUP]
    turn += 1
    # Now and then the model does not stop where the sentence ends: a line that reaches the limit is said again later.
    limit = 40 + len(group[-1][1]) * 2
    sounds, _ = model.generate_voice_clone(
        text=[spoken(text) for _, text in group], language=["Italian"] * len(group), voice_clone_prompt=voice, max_new_tokens=limit
    )
    said = [(line, sound) for line, sound in zip(group, sounds) if len(sound) / RATE * FRAMES < limit - 2]
    for (file, _), sound in said:
        part = pathlib.Path(f"{file}.part")
        soundfile.write(part, finished(sound), RATE, format="WAV", subtype="PCM_16")
        part.replace(file)
    lines = [line for line in lines if line not in [done for done, _ in said]]
    if turn > total:
        raise RuntimeError(f"Il modello non riesce a leggere queste frasi: {[text for _, text in lines]}")
    print(f"voce: {total - len(lines)} frasi su {total}", flush=True)
