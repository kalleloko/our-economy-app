import axios from 'axios';

axios.defaults.baseURL = window.app.apiBase;

const setAuthToken = (token) => {
    if (token) {
        // If a token is provided, set the Authorization header
        axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
    } else {
        // If no token is provided, remove the Authorization header
        delete axios.defaults.headers.common['Authorization'];
    }
};

setAuthToken(localStorage.getItem('token'));

const apiLogin = async (credentials) => {
    try {
        const response = await axios.post('/api-login', credentials);
        const token = response.data.token;

        // Store the token in local storage
        localStorage.setItem('token', token);

        return response.data;
    } catch (error) {
        console.error('Login error:', error);
        throw error;
    }
};

export default axios;

export {
    setAuthToken,
    apiLogin
};
