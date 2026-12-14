"""Short, validated, single-channel WAV transcription; no network calls."""
import json
import sys
import wave
from vosk import KaldiRecognizer, Model, SetLogLevel

SetLogLevel(-1)

def text(result):
    return json.loads(result).get('text','').strip()

with wave.open(sys.argv[1], 'rb') as audio:
    assert (audio.getnchannels(), audio.getsampwidth(), audio.getframerate()) == (1, 2, 16000)
    recognizer=KaldiRecognizer(Model(sys.argv[2]),16000)
    chunks=[]
    while data:=audio.readframes(2048):
        if recognizer.AcceptWaveform(data):
            chunks.append(text(recognizer.Result()))
    chunks.append(text(recognizer.FinalResult()))
    print(' '.join(word for word in chunks if word))
