/**
 * AudioWorkletProcessor: captures mic audio, downsamples to 16kHz mono PCM16,
 * and computes RMS energy for lightweight client-side VAD.
 */
class OpdScribeAudioProcessor extends AudioWorkletProcessor {
    constructor(options) {
        super();
        const opts = (options && options.processorOptions) || {};
        this.targetSampleRate = opts.targetSampleRate || 16000;
        this.inputSampleRate = sampleRate || 48000;
        this.ratio = this.inputSampleRate / this.targetSampleRate;
        this.buffer = [];
        this.chunkSamples = Math.floor(this.targetSampleRate * 0.1); // 100ms chunks (1600 samples)
    }

    process(inputs) {
        const input = inputs[0];
        if (!input || !input[0] || input[0].length === 0) {
            return true;
        }
        const channel = input[0];

        // Linear downsample to 16kHz
        if (this.ratio <= 1.001) {
            for (let i = 0; i < channel.length; i++) {
                this.buffer.push(channel[i]);
            }
        } else {
            const outLen = Math.floor(channel.length / this.ratio);
            for (let i = 0; i < outLen; i++) {
                const idx = i * this.ratio;
                const i0 = Math.floor(idx);
                const i1 = Math.min(i0 + 1, channel.length - 1);
                const frac = idx - i0;
                this.buffer.push(channel[i0] * (1 - frac) + channel[i1] * frac);
            }
        }

        while (this.buffer.length >= this.chunkSamples) {
            const slice = this.buffer.splice(0, this.chunkSamples);
            const pcm16 = new Int16Array(slice.length);
            let sumSq = 0;
            for (let i = 0; i < slice.length; i++) {
                const s = Math.max(-1, Math.min(1, slice[i]));
                sumSq += s * s;
                pcm16[i] = s < 0 ? s * 0x8000 : s * 0x7FFF;
            }
            const rms = Math.sqrt(sumSq / slice.length);
            this.port.postMessage(
                { pcm: pcm16.buffer, rms: rms },
                [pcm16.buffer]
            );
        }

        return true;
    }
}

registerProcessor('opd-scribe-audio-processor', OpdScribeAudioProcessor);
