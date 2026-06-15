class Translator {
    constructor(options) {
        this.getLanguageName = options.getLanguageName;
        if (typeof translate !== 'undefined' && typeof translate.default !== 'undefined') {
            // Using Google Translate engine by default
            translate.default.engine = "google";
        }
    }

    async translate(text, targetLanguage) {
        if (!text) {
            return { success: false, error: 'No text to translate' };
        }

        if (typeof translate === 'undefined' || typeof translate.default === 'undefined') {
            const errorMessage = 'Translation library (translate.js) is not loaded or not properly initialized.';
            console.error(errorMessage);
            return { success: false, error: errorMessage };
        }

        try {
            const translatedText = await translate.default(text, { to: targetLanguage });
            return { success: true, translatedText: translatedText };
        } catch (error) {
            console.error('Translation error:', error);
            // The error object from the library might have a useful message
            const errorMessage = error.message || 'Translation service unavailable';
            return { success: false, error: errorMessage };
        }
    }
}