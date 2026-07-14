import { createSlice, PayloadAction } from '@reduxjs/toolkit';


interface TabState {
    activeTab: number;
}

const initialState: TabState = {
    activeTab: localStorage.getItem('smack_ccp_active_tab') 
        ? Number(localStorage.getItem('smack_ccp_active_tab')) 
        : ((window as any).smack_ccp_data?.activeTab !== undefined ? Number((window as any).smack_ccp_data.activeTab) : 0),
};

const tabSlice = createSlice({
    name: 'tabs',
    initialState,
    reducers: {
        setTab: (state, action: PayloadAction<number>) => {
            state.activeTab = action.payload;
            localStorage.setItem('smack_ccp_active_tab', action.payload.toString());
        },
    },
});

export const { setTab } = tabSlice.actions;

export default tabSlice.reducer;
