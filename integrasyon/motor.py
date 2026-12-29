"""Torch-free BERTurk inference with one ORT CPU session per process."""
from pathlib import Path
from threading import Lock
import json,os
import numpy as np
import onnxruntime as ort
from tokenizers import Tokenizer

HERE=Path(__file__).resolve().parent
OUTPUTS=['duygu','kategori','sikayet']
INPUTS=['input_ids','attention_mask','token_type_ids']

class Analyzer:
    def __init__(self, model_path, token_path=HERE/'tokenizer.json', decision_path=HERE/'kararlar.json'):
        self.policy=json.loads(Path(decision_path).read_text(encoding='utf8'))
        self.tokenizer=Tokenizer.from_file(str(token_path))
        self.tokenizer.enable_truncation(max_length=self.policy['max_length'])
        self.tokenizer.enable_padding(pad_token='[PAD]',pad_id=self.tokenizer.token_to_id('[PAD]'))
        opts=ort.SessionOptions()
        opts.intra_op_num_threads=1
        opts.inter_op_num_threads=1
        opts.execution_mode=ort.ExecutionMode.ORT_SEQUENTIAL
        opts.add_session_config_entry('session.intra_op.allow_spinning','0')
        opts.add_session_config_entry('session.inter_op.allow_spinning','0')
        self.session=ort.InferenceSession(str(model_path),sess_options=opts,providers=['CPUExecutionProvider'])
        assert [a.name for a in self.session.get_inputs()]==INPUTS
        assert [a.name for a in self.session.get_outputs()]==OUTPUTS

    def logits(self,texts):
        enc=self.tokenizer.encode_batch(texts)
        inputs={name:np.asarray([getattr(row,prop) for row in enc],dtype=np.int64)
                for name,prop in zip(INPUTS,['ids','attention_mask','type_ids'],strict=True)}
        return self.session.run(OUTPUTS,inputs)

    def analyze(self,texts):
        m,c,s=self.logits(texts)
        scale=lambda x:1/(1+np.exp(-np.clip(x,-35,35)))
        yes=scale(s)>=self.policy['esikler']['sikayet']
        top=(scale(c)>=self.policy['esikler']['kategori'])|yes
        keys=self.policy['kategoriler']
        return [dict(duygu=self.policy['duygu'][a],kategoriler=sorted(k for k,x in zip(keys,b) if x),
                     sikayetler=sorted(k for k,x in zip(keys,d) if x)) for a,b,d in zip(m.argmax(1),top,yes)]
