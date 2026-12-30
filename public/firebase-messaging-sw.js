importScripts('https://www.gstatic.com/firebasejs/11.10.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/11.10.0/firebase-messaging-compat.js');

const parameters = new URL(self.location.href).searchParams;

firebase.initializeApp({
    apiKey: parameters.get('apiKey'),
    authDomain: parameters.get('authDomain'),
    projectId: parameters.get('projectId'),
    storageBucket: parameters.get('storageBucket'),
    messagingSenderId: parameters.get('messagingSenderId'),
    appId: parameters.get('appId'),
});

firebase.messaging();
