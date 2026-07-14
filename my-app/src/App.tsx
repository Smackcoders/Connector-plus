import React from 'react';
import Layout from './Layout';
import './App.css';
import store from './Store/store';
import { Provider } from 'react-redux';
import { ThemeProvider, createTheme } from '@mui/material/styles';

const theme = createTheme({
  typography: {
    fontFamily: '"Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
    fontSize: 13.5,
    button: {
      textTransform: 'none',
      fontWeight: 500,
    },
    body1: {
      fontSize: '13.5px',
    },
    body2: {
      fontSize: '13.5px',
    }
  },
  components: {
    MuiButton: {
      styleOverrides: {
        root: {
          textTransform: 'none',
        },
      },
    },
    MuiTab: {
      styleOverrides: {
        root: {
          textTransform: 'none',
        },
      },
    },
  }
});

const App: React.FC = () => {
  return (
    <ThemeProvider theme={theme}>
      <Provider store={store}>
        <Layout/>
      </Provider>
    </ThemeProvider>
  );
};

export default App;