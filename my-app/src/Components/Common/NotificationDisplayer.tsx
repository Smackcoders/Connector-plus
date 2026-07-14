import React from 'react';
import { useSelector, useDispatch } from 'react-redux';
import { Snackbar, Alert, IconButton } from '@mui/material';
import CloseIcon from '@mui/icons-material/Close';
import { hideNotification } from '../../Store/Slice/notificationSlice';

const NotificationDisplayer: React.FC = () => {
  const dispatch = useDispatch();
  const { open, message, severity, vertical, horizontal, backgroundColor, color } = useSelector(
    (state: any) => state.notification
  );

  const handleClose = (_event?: React.SyntheticEvent | Event, reason?: string) => {
    if (reason === 'clickaway') {
      return;
    }
    dispatch(hideNotification());
  };

  return (
    <Snackbar
      open={open}
      autoHideDuration={6000}
      onClose={handleClose}
      anchorOrigin={{ vertical, horizontal }}
      sx={{ 
        marginTop: vertical === 'top' ? '64px' : '0px',
        marginBottom: vertical === 'bottom' ? '64px' : '0px'
      }}
    >
      <Alert
        onClose={handleClose}
        severity={severity}
        variant="filled"
        sx={{
          width: '100%',
          backgroundColor: backgroundColor || undefined,
          color: color || undefined,
          boxShadow: '0 4px 20px rgba(0,0,0,0.15)',
          borderRadius: '12px',
          fontWeight: 600,
          fontSize: '0.95rem',
          display: 'flex',
          alignItems: 'center',
          '& .MuiAlert-action': {
            paddingTop: 0,
            paddingBottom: 0,
            alignItems: 'center',
            display: 'flex'
          },
          '& .MuiAlert-icon': {
              display: 'flex',
              alignItems: 'center'
          }
        }}
        action={
          <IconButton
            size="small"
            aria-label="close"
            color="inherit"
            onClick={handleClose}
          >
            <CloseIcon fontSize="small" />
          </IconButton>
        }
      >
        {message}
      </Alert>
    </Snackbar>
  );
};

export default NotificationDisplayer;
