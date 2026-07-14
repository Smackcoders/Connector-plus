import { createSlice, PayloadAction } from '@reduxjs/toolkit';

interface NotificationState {
  open: boolean;
  message: string;
  severity: 'success' | 'error' | 'info' | 'warning';
  vertical: 'top' | 'bottom';
  horizontal: 'left' | 'center' | 'right';
  backgroundColor?: string;
  color?: string;
}

const initialState: NotificationState = {
  open: false,
  message: '',
  severity: 'info',
  vertical: 'top',
  horizontal: 'right',
};

const notificationSlice = createSlice({
  name: 'notification',
  initialState,
  reducers: {
    showNotification: (
      state,
      action: PayloadAction<{
        message: string;
        severity?: 'success' | 'error' | 'info' | 'warning';
        vertical?: 'top' | 'bottom';
        horizontal?: 'left' | 'center' | 'right';
        backgroundColor?: string;
        color?: string;
      }>
    ) => {
      state.open = true;
      state.message = action.payload.message;
      state.severity = action.payload.severity || 'info';
      state.vertical = action.payload.vertical || 'top';
      state.horizontal = action.payload.horizontal || 'right';
      state.backgroundColor = action.payload.backgroundColor;
      state.color = action.payload.color;
    },
    hideNotification: (state) => {
      state.open = false;
    },
  },
});

export const { showNotification, hideNotification } = notificationSlice.actions;
export default notificationSlice.reducer;
